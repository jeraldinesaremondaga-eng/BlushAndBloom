@extends('layouts.app')

@section('content')
<section class="page-head page-head--center">
    <div class="container">
        <h1 class="page-head__title">We can't find that page</h1>
        <p class="page-head__note">The link may be old or mistyped. The collection is a good place to start again.</p>
        <a class="btn btn-bloom btn-lg" href="{{ route('shop.index') }}">Go to the shop</a>
    </div>
</section>
@endsection
