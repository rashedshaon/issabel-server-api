<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title') — Issabel Server API</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css"><style>body{background:#f4f6f9}.sidebar{min-height:100vh;background:#18212b}.sidebar a{color:#d4dbe3;display:block;padding:.55rem 1rem}.sidebar a:hover{background:#263747;text-decoration:none}.secret{font-family:monospace;word-break:break-all}.table td{vertical-align:middle}</style></head>
<body><div class="container-fluid"><div class="row"><nav class="col-md-2 sidebar py-3"><h5 class="text-white px-3">Issabel Server API</h5>
<a href="{{ route('admin.dashboard') }}">Dashboard</a>
<a href="{{ route('admin.api-clients.index') }}">API clients & tokens</a>
<a href="{{ route('admin.calls.index') }}">Call requests</a>
<a href="{{ route('admin.extensions.index') }}">Extensions & caller IDs</a>
<a href="{{ route('admin.resources',['resource'=>'audio-files']) }}">Audio files</a>
<a href="{{ route('admin.webhooks.index') }}">Webhook settings</a>
<a href="{{ route('admin.resources',['resource'=>'webhook-deliveries']) }}">Webhook delivery logs</a>
<a href="{{ route('admin.resources',['resource'=>'api-logs']) }}">API request logs</a>
<a href="{{ route('admin.resources',['resource'=>'failed-jobs']) }}">Failed jobs</a>
<a href="{{ route('admin.resources',['resource'=>'audit-logs']) }}">Audit logs</a>
<a href="{{ route('admin.health') }}">PBX health</a>
<a href="{{ route('admin.settings',['category'=>'telephony']) }}">Telephony settings</a>
<a href="{{ route('admin.settings',['category'=>'general']) }}">General settings</a>
<a href="{{ route('admin.settings',['category'=>'audio']) }}">Audio settings</a>
<a href="{{ route('admin.users.index') }}">Admin users</a>
<form method="post" action="{{ route('admin.logout') }}" class="px-3 mt-3">@csrf<button class="btn btn-outline-light btn-sm">Log out</button></form></nav><main class="col-md-10 p-4">@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif @yield('content')</main></div></div></body></html>
