@extends('layouts.clinical')
@section('title', $pageTitle ?? 'Ortho - Nurse View')

@push('styles')
    @include('clinical.ortho._styles')
@endpush

@section('content')

@include('clinical.ortho._register', ['canEdit' => false])

@endsection
