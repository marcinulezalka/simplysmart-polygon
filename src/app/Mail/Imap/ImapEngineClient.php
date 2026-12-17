<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Polygon\Mail\Imap;

use Carbon\CarbonImmutable;
use DirectoryTree\ImapEngine\Address;
use DirectoryTree\ImapEngine\Exceptions\ImapCommandException;
use DirectoryTree\ImapEngine\Exceptions\ImapConnectionException;
use DirectoryTree\ImapEngine\Exceptions\ImapResponseException;
use DirectoryTree\ImapEngine\FolderInterface;
use DirectoryTree\ImapEngine\Mailbox;
use DirectoryTree\ImapEngine\Message;
use DirectoryTree\ImapEngine\MessageInterface;
use Simplysmart\Polygon\Contracts\ImapClient;
use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Security\PublicHost;
use Throwable;
use ZBateson\MailMimeParser\Header\IdHeader;

/**
 * Klient IMAP na DirectoryTree/ImapEngine: połączenie tylko do hosta publicznego (Security\PublicHost — bez SSRF do
 * sieci wewnętrznej), tylko szyfrowane (`ssl` albo STARTTLS dla MailEncryption::Tls) i zawsze z weryfikacją
 * certyfikatu. Błędy połączenia i serwera zwraca jako ImapUnavailable z komunikatem serwera; każdy inny błąd (np.
 * parsera wiadomości) — z ogólnym komunikatem i bez wyjątku źródłowego, żeby treść poczty nie trafiła do logów
 * ani do `last_error`.
 */
final readonly class ImapEngineClient implements ImapClient
{
    public const int TIMEOUT_SECONDS = 20;

    public function __construct(
        private PublicHost $hosts,
    ) {}

    public function check(ImapSettings $settings): void
    {
        $this->session($settings, function (Mailbox $mailbox) use ($settings): void {
            $this->folder($mailbox, $settings->folder);
        });
    }

    public function fetch(ImapSettings $settings, ?CarbonImmutable $since, int $limit, bool $newestFirst = false): array
    {
        return $this->session($settings, function (Mailbox $mailbox) use ($settings, $since, $limit, $newestFirst): array {
            $query = $this->folder($mailbox, $settings->folder)->messages()->withHeaders()->withBody()->withFlags()->leaveUnread();

            if ($since !== null) {
                $query->since($since);
            }

            $query = $newestFirst ? $query->newest() : $query->oldest();
            $messages = [];

            foreach ($query->limit($limit)->get() as $message) {
                $mapped = $this->toMessage($message);

                if ($mapped !== null) {
                    $messages[] = $mapped;
                }
            }

            return $messages;
        });
    }

    public function move(ImapSettings $settings, array $uids, string $folder): void
    {
        if ($uids === []) {
            return;
        }

        $this->session($settings, function (Mailbox $mailbox) use ($settings, $uids, $folder): void {
            $target = $mailbox->folders()->firstOrCreate($folder)->path();
            $source = $this->folder($mailbox, $settings->folder);

            foreach ($uids as $uid) {
                $message = $source->messages()->withoutBody()->withoutHeaders()->find($uid);

                if ($message instanceof Message) {
                    $message->move($target, true);
                }
            }
        });
    }

    /**
     * Otwiera połączenie, wykonuje $action i zawsze się rozłącza; błędy zamienia na ImapUnavailable.
     *
     * @template T
     *
     * @param callable(Mailbox): T $action
     * @return T
     *
     * @throws ImapUnavailable
     */
    private function session(ImapSettings $settings, callable $action): mixed
    {
        $mailbox = $this->connect($settings);

        try {
            return $action($mailbox);
        } catch (ImapUnavailable $exception) {
            throw $exception;
        } catch (ImapConnectionException|ImapCommandException|ImapResponseException $exception) {
            throw new ImapUnavailable($exception->getMessage(), previous: $exception);
        } catch (Throwable) {
            throw new ImapUnavailable(PackageText::get('imap.unreadable'));
        } finally {
            if ($mailbox->connected()) {
                $mailbox->disconnect();
            }
        }
    }

    /**
     * @throws ImapUnavailable
     */
    private function connect(ImapSettings $settings): Mailbox
    {
        if ($settings->encryption === null) {
            throw new ImapUnavailable(PackageText::get('imap.encryption_required'));
        }

        if (! $this->hosts->allows($settings->host)) {
            throw new ImapUnavailable(PackageText::get('imap.host_not_public'));
        }

        $mailbox = new Mailbox([
            'host' => $settings->host,
            'port' => $settings->port,
            'encryption' => $settings->encryption === MailEncryption::Ssl ? 'ssl' : 'starttls',
            'validate_cert' => true,
            'username' => $settings->username,
            'password' => $settings->password,
            'timeout' => self::TIMEOUT_SECONDS,
        ]);

        try {
            $mailbox->connect();
        } catch (ImapConnectionException|ImapCommandException|ImapResponseException $exception) {
            throw new ImapUnavailable($exception->getMessage(), previous: $exception);
        } catch (Throwable) {
            throw new ImapUnavailable(PackageText::get('imap.connection_failed'));
        }

        return $mailbox;
    }

    /**
     * @throws ImapUnavailable
     */
    private function folder(Mailbox $mailbox, string $path): FolderInterface
    {
        return $mailbox->folders()->find($path) ?? throw new ImapUnavailable(PackageText::get('imap.folder_missing', ['folder' => $path]));
    }

    private function toMessage(MessageInterface $message): ?ImapMessage
    {
        $from = $message->from();

        if ($from === null || $from->email() === '') {
            return null;
        }

        $date = $message->date();
        $text = $message->text();

        return new ImapMessage(
            uid: $message->uid(),
            messageId: self::id($message->messageId()),
            fromEmail: $from->email(),
            fromName: $from->name() === '' ? null : $from->name(),
            subject: trim($message->subject() ?? ''),
            text: $text !== null && trim($text) !== '' ? trim($text) : HtmlText::from($message->html() ?? ''),
            sentAt: $date === null ? null : CarbonImmutable::instance($date),
            seen: $message->isSeen(),
            inReplyTo: self::id($message->inReplyTo()[0] ?? null),
            references: self::references($message),
            toEmails: self::emails($message->to()),
        );
    }

    /**
     * @param Address[] $addresses
     * @return list<string>
     */
    private static function emails(array $addresses): array
    {
        $emails = array_map(static fn(Address $address): string => $address->email(), $addresses);

        return array_values(array_filter($emails, static fn(string $email): bool => $email !== ''));
    }

    /**
     * @return list<string>
     */
    private static function references(MessageInterface $message): array
    {
        $header = $message->header('References');
        $ids = $header instanceof IdHeader ? $header->getIds() : [];

        return array_values(array_filter(array_map(self::id(...), $ids)));
    }

    private static function id(mixed $value): ?string
    {
        $id = is_string($value) ? trim($value, " \t<>") : '';

        return $id === '' ? null : $id;
    }
}
