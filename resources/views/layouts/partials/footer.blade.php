<footer class="footer bg-light py-3 border-top">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center">
    <!-- Left Side -->
    <div class="text-center text-md-left mb-2 mb-md-0">
      &copy; {{ date('Y') }} AssuredRent.com all rights reserved.
    </div>

    <!-- Right Side -->
    {{-- add/update by tanmay das 01-08-26: links now managed via admin/settings -> Social Links tab --}}
    {{-- add/update by tanmay das 29-08-26: via socialUrl() so a bare domain like "facebook.com"
         gets https:// -- without a scheme the browser treats the href as a relative path --}}
    <div class="text-center text-md-right">
      <span class="mr-2">Follow us on social media to get the latest product updates!</span>
      <a href="{{ \App\Support\Settings::socialUrl('SOCIAL_FACEBOOK_URL') }}" target="_blank" rel="noopener" class="text-primary" aria-label="Facebook">
        <i class="fab fa-facebook fa-lg"></i>
      </a>
      <a href="{{ \App\Support\Settings::socialUrl('SOCIAL_LINKEDIN_URL') }}" target="_blank" rel="noopener" class="text-primary ml-2" aria-label="LinkedIn">
        <i class="fab fa-linkedin fa-lg"></i>
      </a>
      <a href="{{ \App\Support\Settings::socialUrl('SOCIAL_TWITTER_URL') }}" target="_blank" rel="noopener" class="text-primary ml-2" aria-label="Twitter">
        <i class="fab fa-twitter fa-lg"></i>
      </a>
      <a href="{{ \App\Support\Settings::socialUrl('SOCIAL_INSTAGRAM_URL') }}" target="_blank" rel="noopener" class="text-primary ml-2" aria-label="Instagram">
        <i class="fab fa-instagram fa-lg"></i>
      </a>
      <a href="{{ \App\Support\Settings::socialUrl('SOCIAL_YOUTUBE_URL') }}" target="_blank" rel="noopener" class="text-primary ml-2" aria-label="Youtube">
        <i class="fab fa-youtube fa-lg"></i>
      </a>
    </div>
  </div>
</footer>
