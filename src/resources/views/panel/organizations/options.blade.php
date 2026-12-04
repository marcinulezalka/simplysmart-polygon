{{-- Opcje listy wyboru organizacji w kolejności drzewa z wcięciem gałęzi (Queries\Organizations\OrganizationList::placeable()).
$rows: list<array{organization: Models\Organization, depth: int}>, $selected: ?string — token wybranej organizacji. --}}
@foreach ($rows as ['organization' => $option, 'depth' => $depth])
    <option value="{{ $option->token }}" @selected($selected === $option->token)>{{ str_repeat("\u{00A0}\u{00A0}", $depth) }}{{ $depth > 0 ? '└ ' : '' }}{{ $option->name }}</option>
@endforeach
