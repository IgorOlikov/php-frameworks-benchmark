<?php
use App\Adapter\Out\Persistence\PostgreSQL\ConnectionFactory;
use App\Adapter\Out\Search\OpenSearch\{OpenSearchClientFactory, OpenSearchProductSearch};

require dirname(__DIR__).'/vendor/autoload.php';
$db = ConnectionFactory::create(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'));
$db->exec(file_get_contents(__DIR__.'/schema.sql'));
$search = new OpenSearchProductSearch(new OpenSearchClientFactory(), [
    'host' => getenv('OPENSEARCH_HOST'), 'index' => getenv('OPENSEARCH_PRODUCT_INDEX'),
    'refresh' => false, 'connect_timeout' => 3, 'timeout' => 5,
]);
$search->ensureIndex();
