<style>
    .list-group-item li, a {
        color: {{$web_config['primary_color']}};
    }

    .list-group-item li, a:hover {
        color: {{$web_config['secondary_color']}};
    }
</style>
<ul class="list-group list-group-flush">
    @foreach($products as $i)
        {{-- Link straight to the product. The old version copied the name into the
             search boxes on mouseover and then submitted every .search_form on the
             page (desktop + mobile); the mobile form submitted last with an empty
             box, so clicking a suggestion searched for nothing. --}}
        <li class="list-group-item p-0">
            <a href="{{route('product', $i->slug)}}" class="d-block px-3 py-2">
                {{$i['name']}}
            </a>
        </li>
    @endforeach
</ul>
