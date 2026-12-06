{{-- add/update by tanmay das 07-10-26: 60x60 cover-image thumbnail for property lists.
     Two ways to call it:
       - with $property (Eloquent, `images` eager-loaded; images() is cover-first), or
       - with $coverPath + $coverTitle, for query-builder rows (e.g. the landlord dashboard).
     The home icon underneath shows when there is no image or the file fails to load. --}}
@php
  if (isset($coverTitle)) {
      $thumbPath  = $coverPath ?? null;
      $thumbTitle = $coverTitle;
  } else {
      $thumbPath  = optional($property->images->first())->image_path;
      $thumbTitle = $property->property_title;
  }
@endphp
<span class="property-thumb">
    @if($thumbPath)
        <img src="{{ asset('public/' . $thumbPath) }}"
             alt="Cover image of {{ $thumbTitle }}"
             width="60" height="60" loading="lazy"
             onerror="this.remove();">
    @endif
    <i class="fas fa-home" aria-hidden="true"></i>
    @unless($thumbPath)<span class="sr-only">No cover image</span>@endunless
</span>
