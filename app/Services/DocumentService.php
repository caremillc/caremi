<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Document;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\Pagination\Paginator;

final readonly class DocumentService
{
    public function __construct(
        private ModelManager $models
    ) {
    }

    public function create(
        string $title,
        ?string $content = null
    ): Document {
        return $this->models->create(
            Document::class,
            [
                'title' => $title,
                'content' => $content,
            ]
        );
    }

    /**
     * @return Paginator<Document>
     */
    public function paginate(
        int $perPage = 15,
        int $page = 1
    ): Paginator {
        return $this->models
            ->query(Document::class)
            ->orderBy('id')
            ->paginate($perPage, $page);
    }

    /**
     * @return Paginator<Document>
     */
    public function trash(
        int $perPage = 15,
        int $page = 1
    ): Paginator {
        return $this->models
            ->query(Document::class)
            ->onlyTrashed()
            ->paginate($perPage, $page);
    }

    public function delete(int $id): void
    {
        $document = $this->models
            ->query(Document::class)
            ->findOrFail($id);

        $this->models->delete($document);
    }

    public function restore(int $id): void
    {
        $document = $this->models
            ->query(Document::class)
            ->onlyTrashed()
            ->findOrFail($id);

        $this->models->restore($document);
    }

    public function forceDelete(int $id): void
    {
        $document = $this->models
            ->query(Document::class)
            ->onlyTrashed()
            ->findOrFail($id);

        $this->models->forceDelete($document);
    }
}
