@props(['url' => config('app.url')])
{{-- The logo is white on transparent, so it needs the brand colour behind it. EmbedMailLogo attaches the file. --}}
<tr>
<td class="header" style="background-color: #a31d1d; padding: 20px 0; text-align: center;">
<a href="{{ $url }}" style="display: inline-block; color: #ffffff; text-decoration: none;">
<img src="cid:{{ \App\Support\EmbedMailLogo::NAME }}" width="96" height="96" alt="{{ config('app.name') }}" style="display: block; width: 96px; height: 96px; border: 0;">
</a>
</td>
</tr>
