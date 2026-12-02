@include('home.heading', ['light' => $light])
@if ($data->isEmpty())
    <x-ui.card><x-ui.empty icon="ri-group-line" :title="__('No batches found')" /></x-ui.card>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($data as $batch)<x-batch-card :batch="$batch" />@endforeach</div>
@endif
