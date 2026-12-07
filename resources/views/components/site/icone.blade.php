{{--
    Icône du site vitrine, écrite directement dans la page (pas de fichier à télécharger : rapide en 3G).
    Les dessins viennent de la maquette Figma, dans resources/svg/site/.
    Les icônes d'une couleur prennent la couleur du texte : <x-site.icone nom="check" class="size-5 text-vert" />
    Les motifs « Le tour » gardent leurs couleurs d'origine.
--}}
@props(['nom'])
{!! \App\Support\Site::icon($nom, $attributes->get('class', 'size-5')) !!}
