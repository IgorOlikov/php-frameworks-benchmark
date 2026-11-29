<?php

use App\Adapter\Out\Search\OpenSearch\OpenSearchProductSearch;
use Illuminate\Support\Facades\Artisan;

Artisan::command('catalog:create-search-index', function (OpenSearchProductSearch $search) {
    $search->ensureIndex();
});
