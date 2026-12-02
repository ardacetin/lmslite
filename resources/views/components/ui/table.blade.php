@props(['size' => 'md'])
<div {{ $attributes->class('w-full overflow-x-auto') }}>
    <table @class(['bui-table', 'bui-table-sm' => $size === 'sm'])>
        @isset($head)<thead><tr>{{ $head }}</tr></thead>@endisset
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
