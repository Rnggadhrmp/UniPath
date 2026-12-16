{{-- Jalur dekoratif tanpa koordinat atau data navigasi kampus. --}}
<div class="campus-motion" aria-hidden="true">
<svg viewBox="0 0 1440 900" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
<defs>
 <radialGradient id="route-halo"><stop stop-color="currentColor" stop-opacity=".55"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></radialGradient>
 <g id="route-junction"><circle r="6" fill="var(--paper)" stroke="currentColor" stroke-width="1.6"/><circle r="2.3" fill="currentColor"/></g>
 <g id="route-light"><circle r="21" fill="url(#route-halo)"/><circle r="5" fill="currentColor"/><circle r="2.6" fill="white"/></g>
 <g id="route-stairs" stroke="currentColor" stroke-width="1.5"><path d="M0 0v27h46V0ZM6 0v27M13 0v27M20 0v27M27 0v27M34 0v27M41 0v27"/></g>
</defs>
<g class="plan" fill="none" stroke="currentColor" stroke-width="1.5">
 <path d="M-6 32H98V0M42 32V0M-8 137H34V98H-8M-6 165H28V234H0M95 240V125H161V85H235V20H381V-4M271 20V0M98 125V87H56V32M109 87h20m-20 0v20a20 20 0 0 0 20-20"/>
 <path d="M665 -8V49H810V-8M724 49V0M836 0V44H957V0M957 44H938V94H1002V206H954V252H849V230M1018 -6V44H1127V0M1172 0V61H1323V-10M1237 61V0M1362 0V105H1450M1398 105V60H1450M1442 225H1390V300H1450M1368 160H1270V102H1225"/>
 <path d="M-5 580H80V703H-4M80 655H0M0 776H46V905M1445 668H1382V752H1442M1382 707H1446M1450 841H1310V912M1352 841V901M1288 910V866H1110V905"/>
 <use href="#route-stairs" x="855" y="17"/><use href="#route-stairs" x="18" y="677"/><use href="#route-stairs" x="1393" y="721"/>
</g>
<g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" class="rails">
 <path id="route-west" d="M-30 54H113Q134 54 134 33V-26"/>
 <path id="route-left" d="M-35 760H40Q63 760 63 737V286Q63 257 34 257H-30"/>
 <path id="route-north" d="M786 -22V80Q786 105 811 105H890Q915 105 915 130V177Q915 199 937 199H1040Q1063 199 1063 176V97Q1063 75 1085 75H1145Q1166 75 1166 54V-30"/>
 <path id="route-east" d="M1465 135H1343Q1321 135 1321 157V183Q1321 204 1342 204H1354Q1375 204 1375 225V568Q1375 591 1398 591H1460"/>
 <path id="route-south" d="M1448 785H1333Q1309 785 1309 809V812Q1309 831 1288 831H1200Q1175 831 1175 856V930"/>
</g>
<g class="stops">
 <use href="#route-junction" x="65" y="54"/><use href="#route-junction" x="63" y="343"/><use href="#route-junction" x="63" y="633"/>
 <use href="#route-junction" x="786" y="49"/><use href="#route-junction" x="855" y="105"/><use href="#route-junction" x="915" y="162"/><use href="#route-junction" x="1004" y="199"/>
 <use href="#route-junction" x="1398" y="135"/><use href="#route-junction" x="1375" y="305"/><use href="#route-junction" x="1375" y="495"/><use href="#route-junction" x="1246" y="831"/>
</g>
<g class="traveller west" data-path="#route-west" data-duration="10" data-offset="4"><use href="#route-light"/></g>
<g class="traveller left" data-path="#route-left" data-duration="23" data-offset="5"><use href="#route-light"/></g>
<g class="traveller north" data-path="#route-north" data-duration="19" data-offset="7"><use href="#route-light"/></g>
<g class="traveller east" data-path="#route-east" data-duration="26" data-offset="11"><use href="#route-light"/></g>
<g class="traveller south" data-path="#route-south" data-duration="16" data-offset="7"><use href="#route-light"/></g>
</svg></div>
<button type="button" class="motion-switch" hidden aria-label="Jeda animasi">
<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path class="pause" d="M6 5h4v14H6zm8 0h4v14h-4Z"/><path class="play" d="M6 4v16l13-8Z"/></svg>
</button>
