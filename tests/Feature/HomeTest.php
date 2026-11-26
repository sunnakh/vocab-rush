<?php

it('renders the home page', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn ($page) => $page->component('Home'));
});
