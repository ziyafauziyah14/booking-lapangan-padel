@if(session('sukses')) <div class="ok" role="status" style="margin-bottom:12px">{{ session('sukses') }}</div> @endif
@if(session('error')) <div class="err" role="alert" style="margin-bottom:12px">{{ session('error') }}</div> @endif
@if($errors->any())
<div class="err" role="alert" style="margin-bottom:12px">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
@endif
