@php
    $blocks = $blocks ?? \App\Support\StatementContent::parse($body ?? '');
@endphp

@foreach ($blocks as $block)
    @switch($block['type'])
        @case('subheading')
            <p class="statement-subheading">{!! \App\Support\StatementContent::inline($block['text']) !!}</p>
            @break

        @case('heading')
            <h2 class="statement-heading">{!! \App\Support\StatementContent::inline($block['text']) !!}</h2>
            @break

        @case('list')
            <ul class="statement-list">
                @foreach ($block['items'] as $item)
                    <li>{!! \App\Support\StatementContent::inline($item) !!}</li>
                @endforeach
            </ul>
            @break

        @case('table')
            <div class="statement-table-wrap">
                <table class="statement-table">
                    <thead>
                        <tr>
                            @foreach ($block['headers'] as $header)
                                <th scope="col">{!! \App\Support\StatementContent::inline($header) !!}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($block['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td>{!! \App\Support\StatementContent::inline($cell) !!}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @break

        @default
            <p>{!! nl2br(\App\Support\StatementContent::inline($block['text'])) !!}</p>
    @endswitch
@endforeach