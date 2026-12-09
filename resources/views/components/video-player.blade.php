{{--
    Our own video player (Plyr) for YouTube, Vimeo and video files. YouTube's logo, title,
    "watch on YouTube" link and suggestions are hidden; the controls are ours.
    <x-video-player :url="$lesson->video_url" :title="$lesson->title" />
--}}
@props(['url', 'title' => null, 'lazy' => false])
@php
    $video = \App\Support\Markdown::videoSource($url);
    $playerStrings = [
        'restart' => __('Restart'), 'rewind' => __('Rewind {seektime}s'), 'play' => __('Play'), 'pause' => __('Pause'),
        'fastForward' => __('Forward {seektime}s'), 'seek' => __('Seek'), 'seekLabel' => __('{currentTime} of {duration}'),
        'played' => __('Played'), 'buffered' => __('Buffered'), 'currentTime' => __('Current time'), 'duration' => __('Duration'),
        'volume' => __('Volume'), 'mute' => __('Mute'), 'unmute' => __('Unmute'), 'enableCaptions' => __('Enable captions'),
        'disableCaptions' => __('Disable captions'), 'download' => __('Download'), 'enterFullscreen' => __('Enter fullscreen'),
        'exitFullscreen' => __('Exit fullscreen'), 'frameTitle' => __('Player for {title}'), 'captions' => __('Captions'),
        'settings' => __('Settings'), 'pip' => __('Picture in picture'), 'menuBack' => __('Go back to previous menu'),
        'speed' => __('Speed'), 'normal' => __('Normal'), 'quality' => __('Quality'), 'loop' => __('Loop'),
        'start' => __('Start'), 'end' => __('End'), 'all' => __('All'), 'reset' => __('Reset'),
        'disabled' => __('Disabled'), 'enabled' => __('Enabled'),
    ];
@endphp
@if ($video)
    <div {{ $attributes->class('video-player aspect-video overflow-hidden rounded-2xl border border-border-button-default bg-black') }}
         data-video-player data-i18n="{{ json_encode($playerStrings) }}" @if ($title) data-title="{{ $title }}" @endif>
        @if ($video['provider'] === 'html5')
            <video src="{{ $video['src'] }}" controls playsinline preload="metadata" class="size-full" @if ($title) aria-label="{{ $title }}" @endif></video>
        @else
            <div class="size-full" data-plyr-provider="{{ $video['provider'] }}" data-plyr-embed-id="{{ $video['id'] }}"></div>
            <noscript>
                <iframe src="{{ $video['provider'] === 'youtube' ? 'https://www.youtube-nocookie.com/embed/'.$video['id'] : 'https://player.vimeo.com/video/'.$video['id'] }}"
                        class="size-full" title="{{ $title }}" allowfullscreen @if ($lazy) loading="lazy" @endif allow="autoplay; encrypted-media; picture-in-picture"></iframe>
            </noscript>
        @endif
    </div>
@endif
