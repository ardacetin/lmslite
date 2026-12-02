@include('home.heading', ['light' => $light])
@if ($data->isEmpty())
    <x-ui.card><x-ui.empty icon="ri-article-line" :title="__('No posts yet')" /></x-ui.card>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($data as $post)<x-post-card :post="$post" />@endforeach</div>
@endif
