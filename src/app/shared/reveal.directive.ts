import { Directive, ElementRef, OnDestroy, OnInit, input, inject } from '@angular/core';

/** Adds a reveal-on-scroll transition to the host element. */
@Directive({
  selector: '[appReveal]',
})
export class RevealDirective implements OnInit, OnDestroy {
  readonly revealDelay = input(0);

  private el = inject<ElementRef<HTMLElement>>(ElementRef);
  private observer?: IntersectionObserver;

  ngOnInit(): void {
    const node = this.el.nativeElement;
    node.classList.add('reveal');
    if ('IntersectionObserver' in window) {
      this.observer = new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            if (entry.isIntersecting) {
              node.style.transitionDelay = `${this.revealDelay()}ms`;
              node.classList.add('reveal-in');
              this.observer?.disconnect();
            }
          }
        },
        { rootMargin: '-40px' },
      );
      this.observer.observe(node);
    } else {
      node.classList.add('reveal-in');
    }
  }

  ngOnDestroy(): void {
    this.observer?.disconnect();
  }
}
