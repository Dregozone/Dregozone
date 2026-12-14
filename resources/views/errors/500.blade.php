@extends('errors.layout')

{{-- No database, session or Livewire here: this page must render whatever broke. --}}
@section('code', '500')
@section('heading', 'Something went wrong')
@section('message', 'An error on my side stopped this page loading. It’s been logged, and trying again in a minute often works.')
