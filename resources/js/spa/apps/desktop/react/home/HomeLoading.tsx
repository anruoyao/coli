import type { ReactNode } from 'react'

type LayoutProps = {
  title: string
  tabs?: ReactNode
  stories?: ReactNode
  sourceTabs?: ReactNode
  children: ReactNode
}

export function HomeLayout({ title, tabs, stories, sourceTabs, children }: LayoutProps) {
  return (
    <section className="react-home-page" aria-labelledby="react-home-title">
      <header className={`react-home-header${tabs ? ' react-home-header--with-tabs' : ''}`}>
        <h1 id="react-home-title">{title}</h1>
        {tabs}
      </header>
      {stories}
      {sourceTabs && <div className="react-home-source-row">{sourceTabs}</div>}
      <div className="react-home-timeline">
        {children}
      </div>
    </section>
  )
}

export function HomeFeedSkeleton({ label }: { label: string }) {
  return (
    <div className="react-home-feed" role="status" aria-label={label} aria-busy="true">
      {[true, false].map(hasMedia => (
        <div className="react-home-skeleton" key={String(hasMedia)} aria-hidden="true">
          <div className="react-home-skeleton__body">
            <div className="react-home-skeleton__author">
              <span className="react-home-skeleton__avatar react-home-placeholder" />
              <span className="react-home-skeleton__byline">
                <span className="react-home-placeholder" />
                <span className="react-home-placeholder" />
              </span>
            </div>
            {hasMedia && <div className="react-home-skeleton__media react-home-placeholder" />}
            <div className="react-home-skeleton__copy">
              <span className="react-home-placeholder" />
              {!hasMedia && <span className="react-home-placeholder" />}
            </div>
            <div className="react-home-skeleton__actions">
              {[0, 1, 2, 3, 4].map(index => <span className="react-home-placeholder" key={index} />)}
            </div>
          </div>
          <span className="react-home-skeleton__menu react-home-placeholder" />
        </div>
      ))}
    </div>
  )
}

export function HomeStorySkeletons({ count }: { count: number }) {
  return Array.from({ length: count }, (_, index) => (
    <span className="react-home-story" key={index} aria-hidden="true">
      <span className="react-home-story__avatar react-home-placeholder" />
      <span className="react-home-story__caption react-home-placeholder" />
    </span>
  ))
}

export function HomeStoriesLayout({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="react-home-stories" aria-label={title}>
      <h2 className="react-home-section-heading">{title}</h2>
      <div className="react-home-stories__track">{children}</div>
    </section>
  )
}

export function HomeStartup({ isGuest, title, storiesLabel, loadingLabel }: {
  isGuest: boolean
  title: string
  storiesLabel: string
  loadingLabel: string
}) {
  return (
    <HomeLayout
      title={title}
      tabs={!isGuest && <div className="react-home-segments react-home-tabs react-home-placeholder" aria-hidden="true" />}
      stories={!isGuest && (
        <HomeStoriesLayout title={storiesLabel}>
          <HomeStorySkeletons count={5} />
        </HomeStoriesLayout>
      )}
    >
      <HomeFeedSkeleton label={loadingLabel} />
    </HomeLayout>
  )
}
