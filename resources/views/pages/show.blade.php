@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title)

@section('content')
    <div class="card">
        <h1>{{ $page->title }}</h1>
        <div>{!! $page->content !!}</div>
    </div>
@endsection
