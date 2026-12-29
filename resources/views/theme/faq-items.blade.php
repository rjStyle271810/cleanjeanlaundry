@if($faqs->isNotEmpty())
<div class="sk_toggle">
    @foreach($faqs as $faq)
        @php($open = ($showNumbers ?? false) && $loop->first)
        <div class="sk_box {{ $open ? 'opened' : '' }}">
            <div class="sk_ques">
                <div class="subheading">
                    @if($showNumbers ?? false)<em class="countNumber">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}.</em>@endif
                    <span>{{ $faq->question }}</span>
                </div>
            </div>
            <div class="sk_ans" @if($open) style="display:block" @endif>
                <div class="editor-text">{!! \App\Support\RichText::render($faq->answer) !!}</div>
            </div>
        </div>
    @endforeach
</div>
@endif
