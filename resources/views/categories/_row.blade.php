<tr @class(['is-root' => $isRoot, 'is-child' => ! $isRoot])>
    <td class="muted">{{ $category->id }}</td>
    <td>{{ $category->name }}</td>
    <td><code>{{ $category->slug }}</code></td>
    <td class="num">{{ $published }}</td>
    <td class="num">{{ $total }}</td>
    <td class="text-right">
        <div class="actions" style="justify-content: flex-end">
            @if ($isRoot)
                <a href="{{ route('categories.create', ['parent_id' => $category->id]) }}">+ подкатегория</a>
            @endif
            <a href="{{ route('categories.edit', $category) }}">Изменить</a>
            <button type="button" class="btn-link danger"
                    data-delete-url="{{ route('categories.destroy', $category) }}"
                    data-delete-name="{{ $category->name }}">Удалить</button>
        </div>
    </td>
</tr>
