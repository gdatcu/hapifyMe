import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TextInput,
  FlatList,
  Image,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { PostCard } from '../components/PostCard';
import { Post, User } from '../types';

export const SearchScreen = ({ navigation }: any) => {
  const [query, setQuery] = useState('');
  const [activeTab, setActiveTab] = useState<'all' | 'users' | 'posts'>('all');
  const [isLoading, setIsLoading] = useState(false);
  const [users, setUsers] = useState<User[]>([]);
  const [posts, setPosts] = useState<Post[]>([]);
  const [trends, setTrends] = useState<{ word: string; count: number }[]>([]);
  const [friendActionLoading, setFriendActionLoading] = useState<string | null>(null);

  // Load trends on mount
  useEffect(() => {
    const fetchTrends = async () => {
      try {
        const res = await api.get('/trends');
        if (res.data?.success && res.data?.data) {
          setTrends(res.data.data.slice(0, 10));
        }
      } catch (e) {
        // silent fallback
      }
    };
    fetchTrends();
  }, []);

  const handleSearch = async (searchTerm = query) => {
    const clean = searchTerm.trim();
    if (!clean) {
      setUsers([]);
      setPosts([]);
      return;
    }

    setIsLoading(true);
    try {
      const res = await api.get(`/search?q=${encodeURIComponent(clean)}&type=all`);
      if (res.data?.success && res.data?.data) {
        setUsers(res.data.data.users || []);
        setPosts(res.data.data.posts || []);
      }
    } catch (e) {
      console.warn('Search failed:', e);
    } finally {
      setIsLoading(false);
    }
  };

  const handleSendFriendRequest = async (targetUsername: string) => {
    setFriendActionLoading(targetUsername);
    try {
      const res = await api.post(`/friends/request/${targetUsername}`);
      if (res.data?.success) {
        Alert.alert('Success', 'Friend request sent!');
        // Update user relationship locally
        setUsers(prev => prev.map(u => {
          if (u.username === targetUsername) {
            return {
              ...u,
              relationship: {
                ...(u.relationship || { is_self: false, is_friend: false, request_received: false, mutual_friends: 0 }),
                request_sent: true,
              },
            };
          }
          return u;
        }));
      } else {
        Alert.alert('Notice', res.data?.message || 'Could not send request');
      }
    } catch (e: any) {
      Alert.alert('Notice', e.response?.data?.message || 'Could not send request');
    } finally {
      setFriendActionLoading(null);
    }
  };

  const renderUserItem = ({ item }: { item: User }) => {
    const rel = item.relationship;
    const isSelf = rel?.is_self;
    const isFriend = rel?.is_friend;
    const requestSent = rel?.request_sent;
    const requestReceived = rel?.request_received;

    return (
      <View style={styles.userCard}>
        <Image
          source={{ uri: getFullImageUrl(item.avatar || item.profile_pic) }}
          style={styles.userAvatar}
        />
        <View style={styles.userInfo}>
          <Text style={styles.userName}>{item.name || `${item.first_name} ${item.last_name}`}</Text>
          <Text style={styles.userHandle}>@{item.username}</Text>
          {rel && rel.mutual_friends > 0 && (
            <Text style={styles.mutualText}>{rel.mutual_friends} mutual friends</Text>
          )}
        </View>

        {!isSelf && (
          <View>
            {isFriend ? (
              <View style={styles.friendBadge}>
                <Ionicons name="checkmark-circle" size={14} color="#10b981" />
                <Text style={styles.friendBadgeText}>Friends</Text>
              </View>
            ) : requestSent ? (
              <View style={styles.requestedBadge}>
                <Ionicons name="time-outline" size={14} color="#f59e0b" />
                <Text style={styles.requestedText}>Pending</Text>
              </View>
            ) : (
              <TouchableOpacity
                style={styles.addFriendBtn}
                disabled={friendActionLoading === item.username}
                onPress={() => handleSendFriendRequest(item.username)}
              >
                {friendActionLoading === item.username ? (
                  <ActivityIndicator size="small" color="#0f172a" />
                ) : (
                  <>
                    <Ionicons name="person-add" size={14} color="#0f172a" />
                    <Text style={styles.addFriendText}>Add</Text>
                  </>
                )}
              </TouchableOpacity>
            )}
          </View>
        )}
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* Search Bar Input */}
      <View style={styles.searchHeader}>
        <View style={styles.searchBar}>
          <Ionicons name="search" size={20} color={colors.textLight} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search people, #tags, or posts..."
            placeholderTextColor={colors.textLight}
            value={query}
            onChangeText={(txt) => {
              setQuery(txt);
              if (txt.trim().length >= 2) {
                handleSearch(txt);
              }
            }}
            onSubmitEditing={() => handleSearch()}
            returnKeyType="search"
          />
          {query.length > 0 && (
            <TouchableOpacity onPress={() => { setQuery(''); setUsers([]); setPosts([]); }}>
              <Ionicons name="close-circle" size={18} color={colors.textLight} />
            </TouchableOpacity>
          )}
        </View>
      </View>

      {/* Segment Tabs */}
      {query.trim().length > 0 && (
        <View style={styles.tabsRow}>
          <TouchableOpacity
            style={[styles.tabBtn, activeTab === 'all' && styles.tabBtnActive]}
            onPress={() => setActiveTab('all')}
          >
            <Text style={[styles.tabText, activeTab === 'all' && styles.tabTextActive]}>
              All ({users.length + posts.length})
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.tabBtn, activeTab === 'users' && styles.tabBtnActive]}
            onPress={() => setActiveTab('users')}
          >
            <Text style={[styles.tabText, activeTab === 'users' && styles.tabTextActive]}>
              People ({users.length})
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.tabBtn, activeTab === 'posts' && styles.tabBtnActive]}
            onPress={() => setActiveTab('posts')}
          >
            <Text style={[styles.tabText, activeTab === 'posts' && styles.tabTextActive]}>
              Posts ({posts.length})
            </Text>
          </TouchableOpacity>
        </View>
      )}

      {/* Content Area */}
      {isLoading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Searching hapifyMe...</Text>
        </View>
      ) : query.trim().length === 0 ? (
        /* Empty Query State: Show Trending Topics */
        <View style={styles.emptyState}>
          <Text style={styles.trendsTitle}>🔥 Trending Hashtags</Text>
          <View style={styles.trendsWrap}>
            {trends.map((t, i) => (
              <TouchableOpacity
                key={i}
                style={styles.trendChip}
                onPress={() => {
                  setQuery(t.word);
                  handleSearch(t.word);
                }}
              >
                <Text style={styles.trendChipText}>#{t.word}</Text>
                <Text style={styles.trendCount}>{t.count}</Text>
              </TouchableOpacity>
            ))}
          </View>
        </View>
      ) : (
        /* Results FlatList */
        <FlatList
          data={activeTab === 'posts' ? posts : activeTab === 'users' ? users : [...users, ...posts]}
          keyExtractor={(item: any) => (item.username ? `u_${item.username}` : `p_${item.id}`)}
          renderItem={({ item }: any) => {
            if (item.username) {
              return renderUserItem({ item });
            }
            return (
              <PostCard
                post={item}
                onPress={() => navigation.navigate('PostDetail', { postId: item.id })}
                onTagPress={(tag) => {
                  setQuery(`#${tag}`);
                  handleSearch(`#${tag}`);
                }}
              />
            );
          }}
          contentContainerStyle={{ paddingBottom: 24, paddingTop: 10 }}
          ListEmptyComponent={
            <View style={styles.noResults}>
              <Ionicons name="search-outline" size={48} color={colors.textLight} />
              <Text style={styles.noResultsTitle}>No results found</Text>
              <Text style={styles.noResultsSubtitle}>Try searching for another name, hashtag, or keyword.</Text>
            </View>
          }
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  searchHeader: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 10,
    backgroundColor: colors.cardBackground,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.inputBackground,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 44,
    borderWidth: 1,
    borderColor: colors.inputBorder,
    gap: 8,
  },
  searchInput: {
    flex: 1,
    color: colors.text,
    fontSize: 15,
  },
  tabsRow: {
    flexDirection: 'row',
    backgroundColor: colors.cardBackground,
    paddingHorizontal: 16,
    paddingBottom: 8,
    gap: 8,
  },
  tabBtn: {
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 20,
    backgroundColor: colors.inputBackground,
  },
  tabBtnActive: {
    backgroundColor: colors.primary,
  },
  tabText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  tabTextActive: {
    color: '#0f172a',
    fontWeight: '700',
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    color: colors.textMuted,
    marginTop: 10,
    fontSize: 14,
  },
  emptyState: {
    padding: 20,
  },
  trendsTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    marginBottom: 14,
  },
  trendsWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
  },
  trendChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.cardBackground,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 20,
    gap: 6,
  },
  trendChipText: {
    color: colors.primary,
    fontSize: 14,
    fontWeight: '700',
  },
  trendCount: {
    color: colors.textLight,
    fontSize: 12,
  },
  userCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.cardBackground,
    borderRadius: 12,
    padding: 12,
    marginHorizontal: 16,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: colors.cardBorder,
  },
  userAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: colors.borderSubtle,
  },
  userInfo: {
    flex: 1,
    marginLeft: 12,
  },
  userName: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  userHandle: {
    color: colors.textMuted,
    fontSize: 13,
  },
  mutualText: {
    color: colors.primary,
    fontSize: 11,
    marginTop: 2,
  },
  addFriendBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primary,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 8,
    gap: 4,
  },
  addFriendText: {
    color: '#0f172a',
    fontSize: 13,
    fontWeight: '700',
  },
  friendBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(16, 185, 129, 0.15)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 8,
    gap: 4,
  },
  friendBadgeText: {
    color: '#10b981',
    fontSize: 12,
    fontWeight: '700',
  },
  requestedBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 8,
    gap: 4,
  },
  requestedText: {
    color: '#f59e0b',
    fontSize: 12,
    fontWeight: '700',
  },
  noResults: {
    alignItems: 'center',
    paddingTop: 60,
    paddingHorizontal: 30,
  },
  noResultsTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    marginTop: 12,
  },
  noResultsSubtitle: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
    marginTop: 6,
  },
});
