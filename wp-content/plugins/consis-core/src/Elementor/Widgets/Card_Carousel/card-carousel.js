/**
 * Carrusel de tarjetas (Swiper compartido en assets/src/shared/carousel.js).
 */
import { autoMount } from '../../../../assets/src/shared/carousel.js';

autoMount('.c-carousel[data-consis-carousel]', 'c-carousel', 'consis-card-carousel');
