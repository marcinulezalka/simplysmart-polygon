@extends('polygon::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('pin_reset.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('pin_reset.body', ['at' => local_date($resetAt, 'LLL')]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('pin_reset.next') }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('pin_reset.warning') }}</p>
@endsection
