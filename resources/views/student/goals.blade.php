@extends('layouts.app')

@section('title', 'Targetku')

@section('content')
<x-page-header title="Targetku" subtitle="Target kecil yang tercapai satu per satu itu hebat. Target bisa dibuat olehmu, orang tua, atau guru."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Targetku' => null]" />
<div style="max-width: 900px">
    @include('partials.goals', ['student' => $student, 'goals' => $goals, 'masteryMap' => $masteryMap, 'competencies' => $competencies, 'canCreate' => true])
</div>
@endsection
