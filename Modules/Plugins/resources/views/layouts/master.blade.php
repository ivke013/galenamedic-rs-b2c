<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Plugins Module</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .plugins-container, .plugin-detail {
            max-width: 1200px;
            margin: 0 auto;
        }
        .plugins-section {
            margin-bottom: 40px;
        }
        .plugins-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .plugin-card {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 5px;
        }
        .plugin-meta {
            margin: 10px 0;
            font-size: 0.9em;
            color: #666;
        }
        .plugin-actions {
            margin-top: 15px;
        }
        .btn {
            padding: 8px 16px;
            margin-right: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-primary { background-color: #007bff; color: white; }
        .btn-success { background-color: #28a745; color: white; }
        .btn-warning { background-color: #ffc107; color: black; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-info { background-color: #17a2b8; color: white; }
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .plugin-info {
            margin: 20px 0;
        }
        .info-row {
            margin: 10px 0;
        }
    </style>
</head>
<body>
    @yield('content')

    <script>
        function installPlugin(name) {
            if (confirm('Are you sure you want to install this plugin?')) {
                fetch('/admin/plugins/install', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ name: name })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Plugin installed successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }

        function uninstallPlugin(id) {
            if (confirm('Are you sure you want to uninstall this plugin?')) {
                fetch(`/admin/plugins/${id}/uninstall`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Plugin uninstalled successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }

        function enablePlugin(id) {
            fetch(`/admin/plugins/${id}/enable`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Plugin enabled successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }

        function disablePlugin(id) {
            if (confirm('Are you sure you want to disable this plugin?')) {
                fetch(`/admin/plugins/${id}/disable`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Plugin disabled successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }

        function updatePlugin(id) {
            if (confirm('Are you sure you want to update this plugin?')) {
                fetch(`/admin/plugins/${id}/update`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Plugin updated successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>
