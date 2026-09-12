@extends('layouts.app')

@section('title', 'Контакты')

@section('content')
    <h2>Контакты</h2>
    <table style="margin-top:16px; border-collapse:collapse; width:100%;">
        @foreach($contacts as $key => $value)
            <tr>
                <td style="padding:8px 12px; border:1px solid #ddd; font-weight:bold; background:#ecf0f1;">{{ $key }}</td>
                <td style="padding:8px 12px; border:1px solid #ddd;">{{ $value }}</td>
            </tr>
        @endforeach
    </table>
@endsection
