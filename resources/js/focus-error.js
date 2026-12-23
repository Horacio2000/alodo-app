/*
 * QA-12 : après un formulaire refusé, le curseur va sur le premier champ en erreur.
 * Sur un petit écran, l'utilisateur voit tout de suite quoi corriger ; avec un lecteur d'écran,
 * il entend le champ et son message (aria-describedby). Les champs en erreur portent aria-invalid="true"
 * (composant x-field, formulaire de contact).
 */
export function focusFirstError() {
    const field = document.querySelector('[aria-invalid="true"]');
    if (!field) {
        return;
    }
    field.focus({ preventScroll: true });
    field.scrollIntoView({ block: 'center' });
}
