@extends('layouts.admin')

@section('title', 'Legal Pages')

{{-- add/update by tanmay das 06-11-26: heading + content of the Privacy Policy, Terms & Conditions and Cookie Policy
     popups opened from the homepage footer. Plain text only (escaped on the site); see App\Support\LegalPages. --}}
@php
    $activeTab = array_key_exists(old('page'), $pages) ? old('page') : $tab;
@endphp

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-balance-scale mr-2"></i> Legal Pages</h4>
        <a href="{{ route('home') }}#footer-legal" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-external-link-alt mr-1"></i> View Homepage
        </a>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            These three pages open as popups from the <strong>Legal Information</strong> links in the homepage footer.
            The <strong>Heading</strong> is the link text and the popup title.
        </p>

        <ul class="nav nav-tabs mb-3" role="tablist">
            @foreach($pages as $key => $p)
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === $key ? 'active' : '' }}" data-toggle="tab" href="#legal-{{ $key }}" role="tab">
                    <i class="{{ $p['icon'] }} mr-1"></i> {{ $p['title'] }}
                </a>
            </li>
            @endforeach
        </ul>

        <div class="tab-content">
            @foreach($pages as $key => $p)
            @php
                $bag = $errors->getBag($key);
                $isOld = old('page') === $key;
                $titleVal = $isOld ? old('title') : $p['title'];
                $contentVal = $isOld ? old('content') : $p['content'];
            @endphp
            <div class="tab-pane fade {{ $activeTab === $key ? 'show active' : '' }}" id="legal-{{ $key }}" role="tabpanel">
                <form method="POST" action="{{ route('admin.legal-pages.update', $key) }}" class="legal-form">
                    @csrf
                    <input type="hidden" name="page" value="{{ $key }}">

                    @if($bag->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($bag->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-lg-7">
                            <div class="form-group">
                                <label for="legal-title-{{ $key }}">Heading <span class="text-danger">*</span></label>
                                <input type="text" id="legal-title-{{ $key }}" name="title" class="form-control legal-title {{ $bag->has('title') ? 'is-invalid' : '' }}"
                                       value="{{ $titleVal }}" maxlength="{{ \App\Support\LegalPages::TITLE_MAX }}" required>
                            </div>
                            <div class="form-group">
                                <label for="legal-content-{{ $key }}">Content <span class="text-danger">*</span></label>
                                <textarea id="legal-content-{{ $key }}" name="content" rows="18"
                                          class="form-control legal-content {{ $bag->has('content') ? 'is-invalid' : '' }}"
                                          maxlength="{{ \App\Support\LegalPages::CONTENT_MAX }}" required aria-describedby="legal-help-{{ $key }}">{{ $contentVal }}</textarea>
                                <small id="legal-help-{{ $key }}" class="form-text text-muted">
                                    Plain text. Leave a <strong>blank line</strong> between paragraphs.
                                    Start a line with <code>## </code> for a sub-heading and <code>- </code> for a bullet point.
                                </small>
                            </div>
                            <div class="d-flex align-items-center flex-wrap" style="gap:.75rem;">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save {{ $p['title'] }}</button>
                                @if($p['updated_at'])
                                    <span class="text-muted small">Last updated {{ \Carbon\Carbon::parse($p['updated_at'])->format('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-5 mt-4 mt-lg-0">
                            <label class="d-block">Popup preview</label>
                            <div class="legal-preview" aria-live="polite">
                                <div class="legal-preview-head">
                                    <span class="legal-preview-title">{{ $titleVal }}</span>
                                </div>
                                <div class="legal-preview-body legal-rendered"></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .legal-content { font-family: inherit; line-height: 1.5; }
    .legal-preview { border: 1px solid #dee2e6; border-radius: .75rem; overflow: hidden; background: #fff; }
    .legal-preview-head { padding: .85rem 1rem; border-bottom: 1px solid #eef0f3; }
    .legal-preview-title { font-weight: 700; font-size: 1.1rem; color: #1C2E4A; }
    .legal-preview-body { padding: 1rem; max-height: 470px; overflow-y: auto; color: #333; font-size: 14px; }
    .legal-rendered p { margin-bottom: .75rem; }
    .legal-rendered ul { padding-left: 1.25rem; margin-bottom: .75rem; }
    .legal-rendered .legal-subheading { font-weight: 700; margin: 1rem 0 .5rem; color: #1C2E4A; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Same format as App\Support\LegalPages::render(); built with textContent, so nothing typed runs as HTML.
    function render(target, text) {
        target.innerHTML = '';
        var para = [], list = [];
        function flushPara() {
            if (!para.length) return;
            var p = document.createElement('p');
            para.forEach(function (line, i) { if (i) p.appendChild(document.createElement('br')); p.appendChild(document.createTextNode(line)); });
            target.appendChild(p); para = [];
        }
        function flushList() {
            if (!list.length) return;
            var ul = document.createElement('ul');
            list.forEach(function (item) { var li = document.createElement('li'); li.textContent = item; ul.appendChild(li); });
            target.appendChild(ul); list = [];
        }
        String(text || '').replace(/\r\n?/g, '\n').split('\n').forEach(function (line) {
            var t = line.trim(), m;
            if (t === '') { flushPara(); flushList(); }
            else if ((m = t.match(/^#{1,3}\s+(.+)$/))) { flushPara(); flushList(); var h = document.createElement('h6'); h.className = 'legal-subheading'; h.textContent = m[1]; target.appendChild(h); }
            else if ((m = t.match(/^[-*]\s+(.+)$/))) { flushPara(); list.push(m[1]); }
            else { flushList(); para.push(t); }
        });
        flushPara(); flushList();
    }

    document.querySelectorAll('.legal-form').forEach(function (form) {
        var title = form.querySelector('.legal-title'),
            content = form.querySelector('.legal-content'),
            pTitle = form.querySelector('.legal-preview-title'),
            pBody = form.querySelector('.legal-rendered');
        function sync() { pTitle.textContent = title.value; render(pBody, content.value); }
        title.addEventListener('input', sync);
        content.addEventListener('input', sync);
        sync();
    });
})();
</script>
@endpush
