@extends('admin.layouts.app', ['pageTitle' => 'Pengaturan Profil'])

@section('page_content')
<x-admin::page-heading title="Pengaturan Profil" subtitle="Kelola nama, email, dan password akun Anda" />

<div class="card p-6 max-w-2xl">
    @include('admin.settings.profile-form', ['user' => $user])
</div>
@endsection