<!-- preloader -->
<div id="preloader" class="preloader">
  <div class="preloader-video-wrap" id="preloader-video-wrap" role="button" tabindex="0" title="Klik za zvuk">
    <video
      class="preloader-video"
      autoplay
      playsinline
      muted
      loop
      aria-hidden="true"
    >
      <source src="{{ current_theme_asset_url('assets/videos/intro.mp4') }}" type="video/mp4" />
    </video>
  </div>
  <div class="pxl-loader-spinner">
    <div class="pxl-loader-bounce1"></div>
    <div class="pxl-loader-bounce2"></div>
    <div class="pxl-loader-bounce3"></div>
  </div>
</div>
<script>
(function () {
  var wrap = document.getElementById('preloader-video-wrap');
  var video = wrap && wrap.querySelector('video');
  if (!video) return;
  function unmute() {
    video.muted = false;
    wrap.removeEventListener('click', unmute);
    wrap.removeEventListener('touchstart', unmute);
    wrap.removeAttribute('title');
  }
  wrap.addEventListener('click', unmute);
  wrap.addEventListener('touchstart', unmute, { passive: true });
})();
</script>
<!-- end preloader -->