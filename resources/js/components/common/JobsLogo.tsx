/** Logo de JOBS Conseil, tracé d'après le fichier d'origine. Prend la couleur du texte ; bleu officiel : #171652. */
export function JobsLogo({ className }: { className?: string }) {
  return (
    <svg viewBox="60 50 888 1085" className={className} role="img" aria-label="JOBS Conseil" fill="currentColor">
      <path fillRule="evenodd" d="M180 50H827C893 59 943 113 948 180V1004C943 1073 887 1129 819 1135H193C121 1129 65 1074 60 1006V177C65 111 114 60 180 50ZM225 77C139 79 103 105 88 177V1003C92 1058 137 1101 192 1106H819C873 1101 916 1058 920 1003V182C917 134 884 94 838 81Q520 72 225 77Z" />
      <path d="M473 277H521V326H473ZM473 407 587 293 679 376 646 408 587 352 521 424V791L580 848 628 803V786L589 745H564V698H603L674 769 675 818 581 909 495 825 410 909 329 828 360 803 410 849 473 788Z" />
    </svg>
  );
}
