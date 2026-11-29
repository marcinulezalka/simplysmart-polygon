@extends('polygon::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('pin_changed.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('pin_changed.body', ['at' => local_date($changedAt, 'LLL')]) }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('pin_changed.warning') }}</p>
@endsection
