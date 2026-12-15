<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\GalleryPhoto;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class GalleryPhotosTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('gallery_photos');
        $this->setPrimaryKey('id');
        $this->setEntityClass(GalleryPhoto::class);
        $this->addBehavior('Timestamp', ['events' => ['Model.beforeSave' => ['created' => 'new']]]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator->allowEmptyString('caption')->maxLength('caption', 300)->allowEmptyString('sort')->integer('sort');
    }
}
