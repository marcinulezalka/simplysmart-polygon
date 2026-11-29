@extends('polygon::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('device_token_reused.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('device_token_reused.body') }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('device_token_reused.warning') }}</p>
@endsection
