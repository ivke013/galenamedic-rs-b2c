@extends('plugins::layouts.master')

@section('title', 'Plugins')

@section('content')
    <div class="plugins-container">
        <h1>Plugins Management</h1>
        
        <div class="plugins-section">
            <h2>Installed Plugins</h2>
            <div class="plugins-list">
                @forelse($installedPlugins as $plugin)
                    <div class="plugin-card">
                        <h3>{{ $plugin->display_name }}</h3>
                        <p>{{ $plugin->description }}</p>
                        <div class="plugin-meta">
                            <span>Version: {{ $plugin->version }}</span>
                            <span>Status: {{ $plugin->status }}</span>
                        </div>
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
                @empty
                    <p>No plugins installed.</p>
                @endforelse
            </div>
        </div>

        <div class="plugins-section">
            <h2>Available Plugins</h2>
            <div class="plugins-list">
                @forelse($availablePlugins as $pluginName)
                    @if(!$installedPlugins->contains('name', $pluginName))
                        <div class="plugin-card">
                            <h3>{{ $pluginName }}</h3>
                            <button class="btn btn-primary" onclick="installPlugin('{{ $pluginName }}')">Install</button>
                        </div>
                    @endif
                @empty
                    <p>No available plugins found.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
