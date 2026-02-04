@extends('plugins::layouts.master')

@section('title', $plugin->display_name)

@section('content')
    <div class="plugin-detail">
        <h1>{{ $plugin->display_name }}</h1>
        
        <div class="plugin-info">
            <div class="info-row">
                <strong>Name:</strong> {{ $plugin->name }}
            </div>
            <div class="info-row">
                <strong>Version:</strong> {{ $plugin->version }}
            </div>
            <div class="info-row">
                <strong>Author:</strong> {{ $plugin->author }}
            </div>
            <div class="info-row">
                <strong>License:</strong> {{ $plugin->license }}
            </div>
            <div class="info-row">
                <strong>Status:</strong> {{ $plugin->status }}
            </div>
            <div class="info-row">
                <strong>Description:</strong> {{ $plugin->description }}
            </div>
        </div>

        @if($plugin->hasError())
            <div class="alert alert-danger">
                <strong>Error:</strong> {{ $plugin->error_message }}
            </div>
        @endif

        <div class="plugin-actions">
            @if($plugin->isEnabled())
                <button class="btn btn-warning" onclick="disablePlugin({{ $plugin->id }})">Disable</button>
            @else
                <button class="btn btn-success" onclick="enablePlugin({{ $plugin->id }})">Enable</button>
            @endif
            <button class="btn btn-info" onclick="updatePlugin({{ $plugin->id }})">Update</button>
            <button class="btn btn-danger" onclick="uninstallPlugin({{ $plugin->id }})">Uninstall</button>
        </div>
    </div>
@endsection
