@extends('polygon::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('account_locked.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('account_locked.body', ['until' => local_date($lockedUntil, 'LLL')]) }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('account_locked.warning') }}</p>
@endsection
