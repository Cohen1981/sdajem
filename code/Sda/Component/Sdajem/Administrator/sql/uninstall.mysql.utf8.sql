alter table `#__sdajem_attendings`
    drop constraint `sdajem_attendings_sdajem_events_id_fk`;

alter table `#__sdajem_attendings`
    drop constraint `sdajem_attendings_users_id_fk`;

alter table `#__sdajem_comments`
    drop constraint `sdajem_comments_sdajem_events_id_fk`;

alter table `#__sdajem_comments`
    drop constraint `sdajem_comments_users_id_fk`;

alter table `#__sdajem_events`
    drop constraint `sdajem_events_contact_details_id_fk`;

alter table `#__sdajem_events`
    drop constraint `sdajem_events_sdajem_locations_id_fk`;

alter table `#__sdajem_events`
    drop constraint `sdajem_events_users_id_fk`;

alter table `#__sdajem_events`
    drop constraint `sdajem_events_users_id_fk_2`;

alter table `#__sdajem_fittings`
    drop constraint `sdajem_fittings_users_id_fk`;

alter table `#__sdajem_locations`
    drop constraint `sdajem_locations_contact_details_id_fk`;

DROP TABLE IF EXISTS `#__sdajem_attendings`;
DROP TABLE IF EXISTS `#__sdajem_comments`;
DROP TABLE IF EXISTS `#__sdajem_events`;
DROP TABLE IF EXISTS `#__sdajem_locations`;
DROP TABLE IF EXISTS `#__sdajem_fittingtypes`;
DROP TABLE IF EXISTS `#__sdajem_fittings`;