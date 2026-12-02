@php($supportContactHtml = $supportContactFooter ?? \Modules\EmailNotification\Support\SupportContact::footer())
@if($supportContactHtml !== '')
    <tr><td align="center" style="padding:12px 16px 0;font-size:12px;line-height:21px;color:#8f8f8f;">{!! $supportContactHtml !!}</td></tr>
@endif
