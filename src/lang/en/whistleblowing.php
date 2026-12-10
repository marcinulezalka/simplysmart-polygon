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

return [
    'form' => [
        'title' => 'Report a breach — :organization',
        'lead' => 'Internal reporting channel: report a breach of law related to the organization. The report goes only to the people authorized to handle it, and your identity is protected.',
        'anonymous' => 'You can report anonymously — leave the personal fields empty. After sending you get a case code: only with it can you check the reply and add information.',
        'identity' => 'Your details (optional)',
        'privacy' => 'We process the data only to receive the report and follow it up; the report is kept 3 years after the year the follow-up ends.',
        'submit' => 'Send the report',
        'have_code' => 'Already have a case code? Check the reply',
    ],
    'submitted' => [
        'title' => 'Report received',
        'lead' => 'Thank you — the report reached the report handlers of :organization. We will acknowledge it within 7 days and give feedback within 3 months at the latest. Your case code:',
        'keep' => 'Save the code now — we will not show it again and it cannot be recovered.',
    ],
    'case' => [
        'title' => 'Whistleblower case',
        'code' => 'Case code',
        'open' => 'Check',
        'unknown' => 'We do not know this case code.',
        'summary' => 'Report :number of :date — status: :status.',
        'deadlines' => 'Acknowledgement by :acknowledge, feedback by :feedback.',
        'feedback' => 'Feedback',
        'messages' => 'Messages',
        'no_messages' => 'No messages.',
        'you' => 'You',
        'handler' => 'Report handler',
        'reply' => 'Your message',
        'send' => 'Send',
        'sent' => 'Message sent.',
    ],
];
