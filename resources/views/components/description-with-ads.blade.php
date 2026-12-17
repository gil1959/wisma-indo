@props([
    'description' => '',
    'middleAd' => null,
    'bottomAd' => null,
])

{!! renderDescriptionWithAds($description, $middleAd, $bottomAd) !!}
