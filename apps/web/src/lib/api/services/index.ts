import { globalService } from "./global.service";
import { homepageService } from "./homepage.service";
import { aboutService } from "./about.service";
import { servicesService } from "./services.service";
import { trainingService } from "./training.service";
import { contactService } from "./contact.service";
import { legalService } from "./legal.service";
import { engineerService } from "./engineer.service";
import { newsService } from "./news.service";
import { reviewsService } from "./reviews.service";
import { bookingService } from "./booking.service";

export * from "./global.service";
export * from "./homepage.service";
export * from "./about.service";
export * from "./services.service";
export * from "./training.service";
export * from "./contact.service";
export * from "./legal.service";
export * from "./engineer.service";
export * from "./news.service";
export * from "./reviews.service";
export * from "./booking.service";
export * from "./engineer-auth.service";
export * from "./engineer-dashboard.service";
export * from "./inspection.service";
export * from "./repair-quote.service";

/**
 * Aggregated content service facade providing convenient access
 * to all CMS domain services.
 */
export const contentService = {
  getGlobal: globalService.getGlobal.bind(globalService),
  getHomePage: homepageService.getHomePage.bind(homepageService),
  getAboutPage: aboutService.getAboutPage.bind(aboutService),
  getServicesPage: servicesService.getServicesPage.bind(servicesService),
  getTrainingPage: trainingService.getTrainingPage.bind(trainingService),
  getContactPage: contactService.getContactPage.bind(contactService),
  getLegalDocument: legalService.getLegalDocument.bind(legalService),
  getDynamicPage: legalService.getDynamicPage.bind(legalService),
  getAllDynamicPages: legalService.getAllDynamicPages.bind(legalService),
  getEngineerApplicationPage: engineerService.getEngineerApplicationPage.bind(engineerService),
  submitEngineerApplication: engineerService.submitApplication.bind(engineerService),
  getArticles: newsService.getArticles.bind(newsService),
  getFeaturedArticle: newsService.getFeaturedArticle.bind(newsService),
  getArticleBySlug: newsService.getArticleBySlug.bind(newsService),
  getCategories: newsService.getCategories.bind(newsService),
  getNewsPageData: newsService.getNewsPageData.bind(newsService),
  subscribeNewsletter: newsService.subscribeNewsletter.bind(newsService),
  getPublicReviews: reviewsService.getPublicReviews.bind(reviewsService),
  verifyReviewToken: reviewsService.verifyReviewToken.bind(reviewsService),
  submitReview: reviewsService.submitReview.bind(reviewsService),
  getBookingServices: bookingService.getBookingServices.bind(bookingService),
  checkAvailability: bookingService.checkAvailability.bind(bookingService),
  createBooking: bookingService.createBooking.bind(bookingService),
  confirmBooking: bookingService.confirmBooking.bind(bookingService),
  getBooking: bookingService.getBooking.bind(bookingService),
};

