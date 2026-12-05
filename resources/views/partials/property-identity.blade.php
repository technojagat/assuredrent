{{-- add/update by tanmay das 07-10-26: property cover-photo header (60x60 square thumbnail + name), laid out like
     the tenant profile's photo + name. Shared by admin and landlord property pages.
     Expects $property with `images` loaded (cover-first); optional $coverCaption.
     A cover whose file is gone falls back to the home icon. --}}
@php
  $coverImg = $property->images->first();
  $coverUrl = ($coverImg && is_file(public_path($coverImg->image_path))) ? asset('public/' . $coverImg->image_path) : null;
@endphp
<div class="property-identity mb-3">
    @if($coverUrl)
        <a href="{{ $coverUrl }}" data-lightbox="property-cover" data-title="{{ e($property->property_title) }}" class="flex-shrink-0 mr-3"
           title="View cover photo">
            <img src="{{ $coverUrl }}" alt="Cover photo of {{ $property->property_title }}"
                 class="property-identity-photo">
        </a>
    @else
        <span class="bg-light text-muted d-inline-flex align-items-center justify-content-center mr-3 flex-shrink-0 property-identity-photo"
              style="font-size:1.4rem;" aria-hidden="true"><i class="fas fa-home"></i></span>
    @endif
    <div style="min-width:0">
        <div class="font-weight-bold"><span class="property-name">{{ $property->property_title }}</span></div>
        {{-- add/update by tanmay das 19-10-26: optional $showIdentifier -- the property ID badge (same badge-dark +
             hashtag convention as the property lists) replaces the caption, for pages that don't list the ID elsewhere --}}
        @if(!empty($showIdentifier) && $property->property_identifier)
            <span class="badge badge-dark mt-1"><i class="fas fa-hashtag mr-1" aria-hidden="true"></i>{{ $property->property_identifier }}</span>
        @else
            <small class="text-muted">{{ $coverUrl ? ($coverCaption ?? 'Cover photo') : 'No cover photo uploaded' }}</small>
        @endif
    </div>
</div>
