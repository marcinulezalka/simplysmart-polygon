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

    'menu' => 'Account',
    'pin_title' => 'Change PIN',
    'pin_intro' => 'Send a code to your e-mail address, then enter your current PIN, the code and a new PIN (:min to :max digits).',
    'send_code' => 'Send code',
    'recovery' => [
        'none' => 'No recovery e-mail',
        'title' => 'Recovery e-mail',
        'current' => 'Confirmed recovery address',
        'email' => 'Recovery e-mail',
        'new_email' => 'New recovery e-mail',
        'same_as_primary' => 'The recovery address must differ from the account address.',
        'code_sent' => 'We have sent a code to the recovery address. Enter it to confirm the address.',
        'code_hint' => 'Code sent to :email.',
        'confirm' => 'Confirm address',
        'remove' => 'Remove recovery e-mail',
        'saved' => 'Recovery e-mail saved.',
        'removed' => 'Recovery e-mail removed.',
    ],
    'code_sent' => 'We have sent a code to the account address.',
    'current_pin' => 'Current PIN',
    'new_pin' => 'New PIN',
    'pin_invalid' => 'The current PIN is incorrect.',
    'code_invalid' => 'The code is incorrect or has expired. Send a new one.',
    'pin_same' => 'The new PIN must differ from the current one.',
    'pin_changed' => 'PIN changed. Your other sessions were signed out and remembered devices revoked.',
    'pin_defined' => 'Your PIN is set.',
    'pin_reset_title' => 'Reset PIN',
    'pin_reset_intro' => 'A reset removes your current PIN — you will set a new one at your next sign-in. Here is how it works:',
    'pin_reset_step_confirm' => 'Open “Reset PIN”, enter your current PIN and confirm.',
    'pin_reset_step_sign_out' => 'The PIN is removed and the account is signed out on every device; remembered devices are revoked.',
    'pin_reset_step_sign_in' => 'Sign in again with your e-mail address and the code sent to it.',
    'pin_reset_step_new_pin' => 'After the code, set a new PIN (:min to :max digits) — from then on you sign in with it as before.',
    'pin_reset_start' => 'Reset PIN',
    'pin_reset_sign_out_notice' => 'Note: confirming signs you out immediately — save any open work first.',
    'pin_reset_confirm' => 'Reset PIN and sign out',
    'pin_reset_done' => 'Your PIN has been reset and you have been signed out on every device. Sign in with the e-mail code and set a new PIN.',
    'devices_title' => 'Trusted devices',
    'devices_empty' => 'You have no remembered devices.',
    'device' => 'Device',
    'device_last_used' => 'Last used',
    'device_expires' => 'Valid until',
    'this_device' => 'This device',
    'device_revoke' => 'Revoke',
    'devices_revoke_all' => 'Revoke all',
    'devices_revoked' => 'The device is no longer trusted: signing in on it requires an e-mail code again.',
    'pin_length' => 'PIN: :min–:max digits',
    'security_title' => 'Security',
    'sign_out_everywhere' => 'Sign out of all devices',
    'signed_out_everywhere' => 'Signed out of all devices.',
    'screen_lock' => [
        'title' => 'Screen locked',
        'lead' => ':name, enter your PIN to get back to work.',
        'pin' => 'PIN',
        'submit' => 'Unlock',
        'invalid' => 'Incorrect PIN.',
        'locked_out' => 'Too many wrong PIN attempts — the account was locked and signed out.',
        'sign_out' => 'Sign out',
    ],
    'organization' => [
        'switch' => 'Switch organization',
        'current' => 'Current organization',
        'switched' => 'You are now working in :name.',
        'unavailable' => 'This organization is not available to your account.',
        'none' => 'Your account does not belong to any organization yet.',
        'default' => 'Default after sign-in',
        'make_default' => 'Set as default',
        'default_saved' => 'After signing in you will work in :name.',
    ],

    'floating_panel' => [
        'saved' => 'Action panel: :position.',
    ],

    'appearance' => [
        'title' => 'Appearance',
        'lead' => 'The colour mode and text size are saved on your account, so you see them on every device after signing in.',
        'theme' => 'Colour mode',
        'font_size' => 'Text size',
        'save' => 'Save appearance',
        'saved' => 'Appearance saved.',
        'reset' => 'Use browser settings',
        'reset_done' => 'Account appearance removed — this browser\'s settings apply.',
    ],
    'profile' => [
        'title' => 'Profile',
        'lead' => 'Your name, avatar and interface language. The e-mail address is used to sign in and is changed by an administrator.',
        'details' => 'Account details',
        'photo' => 'Photo',
        'photo_hint' => 'PNG, JPEG or WebP, up to :size MB. Without a photo the avatar shows your initials on the chosen colour.',
        'photo_file' => 'Photo file',
        'photo_upload' => 'Upload photo',
        'photo_remove' => 'Remove photo',
        'photo_saved' => 'Photo saved.',
        'photo_removed' => 'Photo removed.',
        'photo_rejected' => 'This file cannot be used as a photo. Choose a PNG, JPEG or WebP image.',
        'default_locale' => 'Default (:name)',
        'save' => 'Save profile',
        'saved' => 'Profile saved.',
        'fields' => [
            'name' => 'Full name',
            'email' => 'E-mail address',
            'avatar_color' => 'Avatar colour',
            'locale' => 'Interface language',
            'avatar' => 'photo',
        ],
        'colors' => [
            'slate' => 'Slate',
            'red' => 'Red',
            'amber' => 'Amber',
            'green' => 'Green',
            'teal' => 'Teal',
            'blue' => 'Blue',
            'violet' => 'Violet',
            'pink' => 'Pink',
        ],
    ],
];
