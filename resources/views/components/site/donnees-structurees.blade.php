{{--
    Données structurées (JSON-LD, docs/seo.md) : la même information que la page, écrite pour les moteurs de recherche.
    Utilisation : <x-site.donnees-structurees :data="['@type' => 'FAQPage', ...]" />

    - Ce n'est pas un script exécuté : le navigateur l'ignore, donc la CSP (script-src 'self') ne le bloque pas.
    - JSON_HEX_TAG écrit < et > en \u003C et \u003E : un texte contenant « </script> » ne peut pas fermer la balise.
--}}
@props(['data'])
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
