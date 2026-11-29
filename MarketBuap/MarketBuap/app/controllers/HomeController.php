
<?php

require_once __DIR__ . "/../models/Publication.php";

class HomeController {

    private $publication;

    public function __construct($connection) {
        $this->publication = new Publication($connection);
    }

    public function index() {

        $search = trim($_GET['q'] ?? '');
        $category = $_GET['category'] ?? '';
        $type = $_GET['type'] ?? '';

        // Validar el tipo de publicación
        if (!in_array($type, ['', 'producto', 'servicio'], true)) {
            $type = '';
        }

        // Validar que la categoría sea numérica
        if ($category !== '' && !ctype_digit($category)) {
            $category = '';
        }

        $publications = $this->publication->getCatalog(
            $search,
            $category,
            $type
        );

        $categories = $this->publication->getCategories();

        require __DIR__ . "/../views/home.php";
    }

}
