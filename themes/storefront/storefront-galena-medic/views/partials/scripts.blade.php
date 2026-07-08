<!-- ========== Bundled JS (vendor + app) – single load ========== -->
@once
<script src="{{ current_theme_asset_url('assets/dist/vendor.js') }}" defer></script>
<script src="{{ current_theme_asset_url('assets/dist/app.js') }}" defer></script>
@endonce